<?
  $this->Load_Class('/UnitTest/Case');
  $this->Load_Class('/UnitTest/Report/Memory');
  $this->Load_Interface('/UnitTest/Modifier');

  Use \WLib\UnitTest\Plan\T_Case;

  Use \WLib\UnitTest\Assert;

  #[\Attribute(\Attribute::TARGET_METHOD)]
  Class C_Test_Modifier_Marker
  {
  }

  Class Test_UnitTest_Modifier Extends C_UnitTest_Case
  {
    Function Check($Name, $Cond)
    {
      $Assert=\WLib\UnitTest\C_Assert::Get();
      $Old   =$Assert->GetContext();
      $Res   =Assert::True($Cond, $Name);
      $Assert->SetContext($Old);
      Return $Res;
    }

    Function TestModifiers()
    {
      $Loader=$this->Object_GetLoader();
      $Sample=New Class
      {
        Var $Ran=[];

        Function Test_A() { $this->Ran[]='A'; }
        Function Test_B() { $this->Ran[]='B'; }
        Function Test_WithArgs($Value) { $this->Ran[]=$Value; }
        Function Test_ThrowsRuntimeException() { Throw New \RuntimeException('expected'); }
        Function Test_Skipped() { $this->Ran[]='S'; }
        Function Test_DependsOnPass() { $this->Ran[]='D'; }
        Function Test_DependsOnSkipped() { $this->Ran[]='F'; }
        #[C_Test_Modifier_Marker]
        Function Test_AttributeSkipped() { $this->Ran[]='Q'; }
      };
      $Ctx=$Loader->Create_Object('/UnitTest/Context');
      $Reporter=New \WLib\UnitTest\Report\C_Memory();
      $Ctx->SetReport($Reporter);

      $Ctx->AddModifier(New Class Implements \WLib\UnitTest\I_Modifier
      {
        Function Modifier_Modify($Object, T_Case $Case):T_Case
        {
          $Res=[];
          ForEach($Case->Tests As $Test)
            If($Test->Name!=='Test_B')
            {
              If($Test->Name==='Test_WithArgs')
                $Test->Args=['X'];
              If($Test->Name==='Test_ThrowsRuntimeException')
                $Test->ExpectedException=Static Fn(\Throwable $Exception)=>$Exception InstanceOf \RuntimeException;
              If($Test->Name==='Test_Skipped')
                $Test->Skip='not needed';
              If($Test->Name==='Test_A')
              {
                $Test->Groups=['fast'];
                $Test->Tags=['unit'];
              }
              If($Test->Name==='Test_DependsOnPass')
                $Test->Depends=['Test_A'];
              If($Test->Name==='Test_DependsOnSkipped')
                $Test->Depends=['Test_Skipped'];
              ForEach($Test->Attributes As $Attribute)
                If($Attribute->GetName()===C_Test_Modifier_Marker::class)
                  $Test->Skip='attribute';
              $Res[]=$Test;
            }
          $Case->Tests=$Res;
          Return $Case;
        }
      });

      $Ctx->RunTest($Sample);

      $Ends=[];
      $RuntimeExceptionPassed=False;
      $SkippedEvent=[];
      $GroupedEvent=[];
      $DependentSkipped=[];
      $AttributeSkipped=[];
      ForEach($Reporter->Events As $Event)
        If($Event['Type']==='Method' && $Event['Event']==='End')
        {
          $Ends[]=$Event['Name'];
          If($Event['Name']==='Test_ThrowsRuntimeException')
            $RuntimeExceptionPassed=$Event['Passed']===True;
          If($Event['Name']==='Test_Skipped')
            $SkippedEvent=$Event;
          If($Event['Name']==='Test_A')
            $GroupedEvent=$Event;
          If($Event['Name']==='Test_DependsOnSkipped')
            $DependentSkipped=$Event;
          If($Event['Name']==='Test_AttributeSkipped')
            $AttributeSkipped=$Event;
        }

      $this->Check('Modifier removed Test_B'    , $Sample->Ran===['A', 'X', 'D']);
      $this->Check('Modifier changed report'    , $Ends===['Test_A', 'Test_WithArgs', 'Test_ThrowsRuntimeException', 'Test_Skipped', 'Test_DependsOnPass', 'Test_DependsOnSkipped', 'Test_AttributeSkipped']);
      $this->Check('Modifier supplied args'     , $Sample->Ran===['A', 'X', 'D']);
      $this->Check('Modifier expected exception', $RuntimeExceptionPassed);
      $this->Check('Modifier skipped method'    , $SkippedEvent && $SkippedEvent['Skipped']===True && $SkippedEvent['Message']==='not needed');
      $this->Check('Modifier sets groups/tags'  , $GroupedEvent && $GroupedEvent['Groups']===['fast'] && $GroupedEvent['Tags']===['unit']);
      $this->Check('Modifier dependency skipped', $DependentSkipped && $DependentSkipped['Skipped']===True && $DependentSkipped['Message']==='Dependency failed: Test_Skipped');
      $this->Check('Modifier reads attributes'  , $AttributeSkipped && $AttributeSkipped['Skipped']===True && $AttributeSkipped['Message']==='attribute');

      $Ctx->Dispose();

      $SkippedAll=New Class
      {
        Var $Ran=False;

        Function Test_ClassSkipped() { $this->Ran=True; }
      };
      $SkipCtx=$Loader->Create_Object('/UnitTest/Context');
      $SkipReporter=New \WLib\UnitTest\Report\C_Memory();
      $SkipCtx->SetReport($SkipReporter);
      $SkipCtx->AddModifier(New Class Implements \WLib\UnitTest\I_Modifier
      {
        Function Modifier_Modify($Object, T_Case $Case):T_Case
        {
          $Case->Skip='class skipped';
          Return $Case;
        }
      });
      $SkipCtx->RunTest($SkippedAll);

      $ClassSkipped=False;
      ForEach($SkipReporter->Events As $Event)
        If($Event['Type']==='Method' && $Event['Event']==='End')
          $ClassSkipped=$Event['Skipped']===True && $Event['Message']==='class skipped';
      $this->Check('Modifier skips whole test class', $SkippedAll->Ran===False && $ClassSkipped);

      $SkipCtx->Dispose();
    }
  }
