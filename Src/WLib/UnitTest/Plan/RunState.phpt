<?
NameSpace WLib\UnitTest\Plan;

Use \WLib\System\T_ThreadVars As ThreadVars;

Class T_RunState
{
  Var $Context    ;
  Var $Assert     ;
  Var $OldContext ;
  Var $OldReporter;
  Var $Vars       ;

  Static Function Begin($Context, String $Name='Test'):Self
  {
    $Vars=ThreadVars::Push($Name);
    $Assert=\WLib\UnitTest\C_Assert::Get();
    $OldContext=$Assert->GetContext();
    $OldReporter=$Context->Reporter;
    $Assert->SetContext($Context);
    If(!$Context->Reporter)
      $Context->Reporter=New \WLib\UnitTest\Report\C_Log($Context->Object_GetLoader()->_GetLogger());
    Return New Self($Context, $Assert, $OldContext, $OldReporter, $Vars);
  }

  Function __Construct($Context, $Assert, $OldContext, $OldReporter, $Vars)
  {
    $this->Context    =$Context    ;
    $this->Assert     =$Assert     ;
    $this->OldContext =$OldContext ;
    $this->OldReporter=$OldReporter;
    $this->Vars       =$Vars       ;
  }

  Function __Destruct()
  {
    $this->Assert->SetContext($this->OldContext);
    $this->Context->Reporter=$this->OldReporter;
    ThreadVars::Pop($this->Vars);
  }
}
