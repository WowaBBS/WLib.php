<?
  $this->Load_Class('/UnitTest/Case');
  $this->Load_Class('/UnitTest/Report/Memory');
  $this->Load_Interface('/UnitTest/Modifier');

  Class Test_UnitTest_Modifier Extends C_UnitTest_Case
  {
    Function Check($Name, $Cond)
    {
      $Assert=\WLib\UnitTest\C_Assert::Get();
      $Old   =$Assert->GetContext();
      $Res   =$this->AssertTrue($Cond, $Name);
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
      };
      $Ctx=$Loader->Create_Object('/UnitTest/Context');
      $Reporter=New \WLib\UnitTest\Report\C_Memory();
      $Ctx->SetReport($Reporter);

      $Ctx->AddModifier(New Class Implements \WLib\UnitTest\I_Modifier
      {
        Function Modifier_Modify($Object, Array $Case):Array
        {
          $Res=[];
          ForEach($Case['Tests'] As $Test)
            If($Test['Name']!=='Test_B')
            {
              If($Test['Name']==='Test_WithArgs')
                $Test['Args']=['X'];
              If($Test['Name']==='Test_ThrowsRuntimeException')
                $Test['ExpectedException']=Static Fn(\Throwable $Exception)=>$Exception InstanceOf \RuntimeException;
              $Res[]=$Test;
            }
          $Case['Tests']=$Res;
          Return $Case;
        }
      });

      $Ctx->RunTest($Sample);

      $Ends=[];
      $RuntimeExceptionPassed=False;
      ForEach($Reporter->Events As $Event)
        If($Event['Type']==='Method' && $Event['Event']==='End')
        {
          $Ends[]=$Event['Name'];
          If($Event['Name']==='Test_ThrowsRuntimeException')
            $RuntimeExceptionPassed=$Event['Passed']===True;
        }

      $this->Check('Modifier removed Test_B'    , $Sample->Ran===['A', 'X']);
      $this->Check('Modifier changed report'    , $Ends===['Test_A', 'Test_WithArgs', 'Test_ThrowsRuntimeException']);
      $this->Check('Modifier supplied args'     , $Sample->Ran[1]==='X');
      $this->Check('Modifier expected exception', $RuntimeExceptionPassed);

      $Ctx->Dispose();
    }
  }
