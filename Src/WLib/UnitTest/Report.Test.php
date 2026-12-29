<?
  $this->Load_Class('/UnitTest/Case');
  $this->Load_Type('/UnitTest/Report');
  $this->Load_Interface('/UnitTest/Report');
  $this->Load_Class('/UnitTest/Report/Memory');
  $this->Load_UnitTest('/UnitTest/Report/Sample');

  Use \WLib\UnitTest\Assert;

  Class Test_UnitTest_Report Extends C_UnitTest_Case
  {
    Function Check($Name, $Cond)
    {
      $Assert=\WLib\UnitTest\C_Assert::Get();
      $Old   =$Assert->GetContext();
      $Res   =Assert::True($Cond, $Name);
      $Assert->SetContext($Old);
      Return $Res;
    }

    Function Quiet(Callable $Fn)
    {
      $Logger=$this->Object_GetLoader()->GetLogger();
      $Was   =$Logger->IsDisabled();
      $Logger->Disable();
      Try
      {
        Return $Fn();
      }
      Finally
      {
        $Logger->Enable(!$Was);
      }
    }

    Function TestTree()
    {
      $Loader=$this->Object_GetLoader();
      $Sample=$Loader->Create_UnitTest('/UnitTest/Report/Sample');
      $Ctx=$Sample->Test_GetContext();
      $Reporter=New \WLib\UnitTest\Report\C_Memory();
      $Ctx->SetReport($Reporter);
      $this->Quiet(Fn()=>$Sample->Test_Run());

      $Events=$Reporter->Events;
      $this->Check('14 report events'               , Count($Events)===14);
      $First=$Events[0];
      $this->Check('First event is case begin'      , $First['Event']==='Begin' && $First['Type']==='Case' && $First['Name']==='Test_UnitTest_Report_Sample' && $First['Passed']===Null);
      $this->Check('Last event is case end'         , $Events[13]['Event']==='End' && $Events[13]['Type']==='Case' && $Events[13]['Passed']===False);

      $this->Check('Assert begin has passed null'   , $Events[2]['Event']==='Begin' && $Events[2]['Type']==='Assert' && $Events[2]['Passed']===Null);
      $this->Check('Positive assert passed'         , $Events[3]['Event']==='End' && $Events[3]['Passed']===True);
      $this->Check('Positive method passed'         , $Events[4]['Event']==='End' && $Events[4]['Type']==='Method' && $Events[4]['Passed']===True);
      $this->Check('Negative assert failed'         , $Events[7]['Event']==='End' && $Events[7]['Passed']===False);
      $this->Check('Negative method failed'         , $Events[8]['Event']==='End' && $Events[8]['Type']==='Method' && $Events[8]['Passed']===False);
      $this->Check('Unexpected exception node'      , $Events[11]['Type']==='Exception' && $Events[11]['Passed']===False && $Events[12]['Passed']===False);
      $this->Check('Exception method failed'        , $Events[12]['Type']==='Method' && $Events[12]['Passed']===False);

      $Sample->Dispose();
    }
  }
